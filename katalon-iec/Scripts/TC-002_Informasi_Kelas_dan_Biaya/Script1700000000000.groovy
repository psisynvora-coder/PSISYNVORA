import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/')
WebUI.click(findTestObject('Object Repository/Page_Navbar_Publik/menu_Informasi_Kelas'))
WebUI.waitForPageLoad(10)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/judul_Ringkasan_Biaya'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/tabel_Ringkasan_Biaya'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/baris_Children'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/baris_Elementary'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/baris_Intermediate'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/baris_Conversation'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/kartu_Program_Children'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/kartu_Program_Elementary'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/kartu_Program_Intermediate'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/kartu_Program_Conversation'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/info_Kuota_Maksimal_13'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Informasi_Kelas/info_Syarat_Kenaikan_Level'))
WebUI.closeBrowser()
