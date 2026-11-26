import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('admin', 'admin01', 'Admin@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/proses-saw')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_SAW/heading_Pengurutan_Prioritas'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_SAW/select_Kelompok_Kelas'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_SAW/btn_Muat_Kelompok'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_SAW/tabel_Kriteria_SAW'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_SAW/badge_Total_Bobot'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_SAW/tabel_Hasil_Perankingan'))
WebUI.closeBrowser()
