import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('admin', 'admin01', 'Admin@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/data-kelas')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_DataKelas/heading_Data_Kelas'))
WebUI.click(findTestObject('Object Repository/Page_Admin_DataKelas/btn_Tambah_Kelompok'))
WebUI.waitForElementVisible(findTestObject('Object Repository/Page_Admin_DataKelas/input_kuota'), 5)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_DataKelas/select_level_id'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_DataKelas/select_jadwal_id'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_DataKelas/btn_Simpan_Kelompok'))
WebUI.closeBrowser()
